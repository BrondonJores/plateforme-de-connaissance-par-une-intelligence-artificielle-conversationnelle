from __future__ import annotations

import ipaddress
import re
from urllib.parse import urlparse, urlunparse

import httpx
from haystack.components.converters import HTMLToDocument
from haystack.components.fetchers import LinkContentFetcher

from .schemas import SearchResult, SourceRecord, WebSearchPayload
from .settings import Settings


class WebSearchPipeline:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self.fetcher = LinkContentFetcher()
        self.converter = HTMLToDocument()

    def is_ready(self) -> bool:
        if not self.settings.web_search_enabled or self.settings.searxng_url == '':
            return False

        try:
            response = httpx.get(
                f'{self.settings.searxng_url}/search',
                params={'q': 'healthcheck', 'format': 'json'},
                timeout=min(5, self.settings.search_timeout),
            )
            return response.status_code == 200
        except Exception:
            return False

    def collect_sources(self, query: str, web_search: WebSearchPayload) -> list[dict]:
        if query.strip() == '' or not self.is_ready():
            return []

        results = self.search(query, web_search)
        if results == []:
            return []

        documents = self.fetch_documents(results)
        if documents == []:
            return []

        documents_by_url = {self.normalize_url(document.get('url', '')): document for document in documents}
        sources: list[dict] = []

        for result in results:
            normalized_url = self.normalize_url(result.url)
            document = documents_by_url.get(normalized_url)
            if document is None:
                continue

            passages = self.select_passages(document.get('content', ''), query)
            if passages == []:
                continue

            sources.append(
                SourceRecord(
                    title=document.get('title') or result.title,
                    url=result.url,
                    snippet=passages[0],
                    engine=result.engine,
                    passages=passages,
                ).model_dump()
            )

            if len(sources) >= self.settings.fetch_max_links:
                break

        return sources

    def search(self, query: str, web_search: WebSearchPayload) -> list[SearchResult]:
        params = {
            'q': query,
            'format': 'json',
            'language': self.settings.search_language,
            'categories': self.settings.search_categories,
            'safesearch': self.settings.search_safe_search,
        }

        try:
            response = httpx.get(
                f'{self.settings.searxng_url}/search',
                params=params,
                timeout=self.settings.search_timeout,
                headers={'Accept': 'application/json'},
            )
            response.raise_for_status()
        except Exception:
            return []

        allowed_domains = self.normalize_domains(web_search.allowed_domains)
        limit = max(1, min(10, web_search.max_results or self.settings.search_max_results))
        candidates: list[SearchResult] = []
        seen: set[str] = set()

        for row in response.json().get('results', []):
            url = str(row.get('url', '')).strip()
            normalized = self.normalize_url(url)
            if normalized == '' or normalized in seen or not self.is_safe_url(url):
                continue
            if not self.matches_allowed_domains(url, allowed_domains):
                continue

            seen.add(normalized)
            candidates.append(
                SearchResult(
                    title=str(row.get('title', '')).strip() or normalized,
                    url=url,
                    snippet=str(row.get('content', '')).strip(),
                    engine=str(row.get('engine', '')).strip(),
                )
            )

        ranked = sorted(candidates, key=lambda result: self.source_rank(query, result), reverse=True)

        return ranked[:limit]

    def fetch_documents(self, results: list[SearchResult]) -> list[dict]:
        urls = [result.url for result in results[: self.settings.fetch_max_links] if self.is_safe_url(result.url)]
        if urls == []:
            return []

        try:
            streams = self.fetcher.run(urls=urls).get('streams', [])
            documents = self.converter.run(sources=streams).get('documents', [])
        except Exception:
            return []

        parsed: list[dict] = []
        for document in documents:
            meta = getattr(document, 'meta', {}) or {}
            content = self.clean_text(getattr(document, 'content', '') or '')
            if len(content) < 120:
                continue

            parsed.append(
                {
                    'url': str(meta.get('url', '')).strip(),
                    'title': str(meta.get('title', '')).strip(),
                    'content': content,
                }
            )

        return parsed

    def build_grounded_system(self, base_system: str | None, sources: list[dict]) -> str:
        source_blocks = []
        for index, source in enumerate(sources, start=1):
            passages = '\n'.join(f'- {passage}' for passage in source.get('passages', [])[:3])
            source_blocks.append(
                f"[Source {index}] {source.get('title', '')}\n"
                f"URL: {source.get('url', '')}\n"
                f"Passages:\n{passages}"
            )

        additions = [
            base_system or '',
            'Tu réponds uniquement à partir des sources fournies ci-dessous.',
            'Si les sources sont insuffisantes ou contradictoires, dis-le clairement.',
            'Ne réponds pas à partir de ta mémoire si une vérification web était nécessaire.',
            'Cite les faits de manière sobre et fidèle.',
            '\n\n'.join(source_blocks),
        ]

        return '\n\n'.join(block for block in additions if block.strip() != '')

    def normalize_domains(self, domains: list[str]) -> list[str]:
        normalized = []
        for domain in domains:
            cleaned = re.sub(r'^https?://', '', domain.strip(), flags=re.IGNORECASE).rstrip('/')
            if cleaned != '' and ' ' not in cleaned:
                normalized.append(cleaned.lower())
        return normalized[:10]

    def matches_allowed_domains(self, url: str, allowed_domains: list[str]) -> bool:
        if allowed_domains == []:
            return True

        hostname = (urlparse(url).hostname or '').lower()
        if hostname == '':
            return False

        return any(hostname == domain or hostname.endswith(f'.{domain}') for domain in allowed_domains)

    def normalize_url(self, url: str) -> str:
        parsed = urlparse(url)
        if parsed.scheme not in {'http', 'https'}:
            return ''

        return urlunparse((parsed.scheme, parsed.netloc.lower(), parsed.path, '', parsed.query, ''))

    def is_safe_url(self, url: str) -> bool:
        parsed = urlparse(url)
        if parsed.scheme not in {'http', 'https'} or not parsed.hostname:
            return False

        hostname = parsed.hostname.lower()
        if hostname in {'localhost', '127.0.0.1'}:
            return False

        try:
            ip = ipaddress.ip_address(hostname)
            return not (ip.is_private or ip.is_loopback or ip.is_link_local or ip.is_reserved)
        except ValueError:
            return True

    def clean_text(self, text: str) -> str:
        return re.sub(r'\s+', ' ', text).strip()

    def tokenize(self, text: str) -> list[str]:
        return [token for token in re.findall('[a-zA-Z\u00c0-\u00ff0-9]{3,}', text.lower())]

    def select_passages(self, content: str, query: str) -> list[str]:
        cleaned_content = self.strip_structured_noise_blocks(content)
        segments = [segment.strip() for segment in re.split(r'(?<=[.!?])\s+', cleaned_content) if len(segment.strip()) >= 80]
        if segments == []:
            return []

        query_tokens = set(self.tokenize(query))
        office_query = self.is_public_office_query(query.lower())
        office_tokens = {
            token
            for token in self.tokenize(query)
            if token.lower() in {
                'président',
                'president',
                'premier',
                'ministre',
                'prime',
                'minister',
                'roi',
                'king',
                'reine',
                'queen',
                'ceo',
                'pdg',
                'gouverneur',
                'governor',
                'maire',
                'mayor',
            }
        }
        scored: list[tuple[int, int, str]] = []
        for index, segment in enumerate(segments):
            if self.looks_like_structured_noise(segment):
                continue

            tokens = set(self.tokenize(segment))
            if office_query and office_tokens and not office_tokens.intersection({token.lower() for token in tokens}):
                continue

            overlap = len(query_tokens.intersection(tokens))
            score = overlap * 10
            if query.lower() in segment.lower():
                score += 20
            if score > 0:
                scored.append((score, index * -1, segment))

        if scored == []:
            if office_query:
                return []

            scored = [
                (1, index * -1, segment)
                for index, segment in enumerate(segments[:3])
                if not self.looks_like_structured_noise(segment)
            ]

        best = sorted(scored, reverse=True)[:3]
        unique: list[str] = []
        for _, _, segment in best:
            trimmed = segment[:420].strip()
            if trimmed not in unique:
                unique.append(trimmed)

        return unique

    def strip_structured_noise_blocks(self, text: str) -> str:
        without_pipes = re.sub(r'(?:\|\s*[^|]{0,80}){4,}\|?', ' ', text)
        without_source_labels = re.sub(r'\bSources?\b\s*\d*\s*référence\(s\)', ' ', without_pipes, flags=re.IGNORECASE)
        return re.sub(r'\s+', ' ', without_source_labels).strip()

    def looks_like_structured_noise(self, text: str) -> bool:
        lowered = text.lower()
        compact = re.sub(r'\s+', ' ', lowered).strip()
        if compact == '':
            return True

        pipe_count = compact.count('|')
        digit_groups = len(re.findall(r'\d[\d\s.,]*', compact))
        currency_count = len(re.findall(r'(?:\$|€|£|dollars?|usd|eur|mad)', compact))
        percent_count = compact.count('%')

        if pipe_count >= 4:
            return True

        if digit_groups >= 6 and (currency_count >= 2 or percent_count >= 2):
            return True

        if len(re.findall(r'\b\d+\b', compact)) >= 8 and len(re.findall(r'\b[a-zà-ÿ]{1,3}\b', compact)) >= 8:
            return True

        if 'sources' in compact and 'référence' in compact:
            return True

        if compact.startswith('|') or compact.endswith('|'):
            return True

        return False

    def source_rank(self, query: str, result: SearchResult) -> tuple[int, int]:
        hostname = (urlparse(result.url).hostname or '').lower()
        title_lower = result.title.lower()
        snippet_lower = result.snippet.lower()
        score = 0

        if self.is_public_office_query(query.lower()):
            if any(token in hostname for token in ['.gov', '.gouv', '.go.', '.gc.']):
                score += 50
            if any(token in hostname for token in ['presidence', 'presidency', 'primature', 'parliament', 'senat', 'senate']):
                score += 40
            if 'britannica.com' in hostname:
                score += 35
            if 'wikipedia.org' in hostname:
                score += 10
            if any(token in title_lower or token in snippet_lower for token in ['présidence', 'presidency', 'prime minister', 'président', 'president']):
                score += 20

        if result.snippet.strip() != '':
            score += 5

        return score, -len(result.url)

    def is_public_office_query(self, query: str) -> bool:
        return any(
            token in query
            for token in [
                'président',
                'president',
                'premier ministre',
                'prime minister',
                'roi',
                'king',
                'reine',
                'queen',
                'chef d\'état',
                'chef d\'etat',
                'head of state',
                'ceo',
                'pdg',
                'ministre',
                'gouverneur',
                'governor',
                'maire',
                'mayor',
            ]
        )
