from __future__ import annotations

import sys
import types
import unittest

pydantic_module = types.ModuleType('pydantic')


class _FakeBaseModel:
    def __init__(self, **kwargs):
        for key, value in kwargs.items():
            setattr(self, key, value)

    def model_dump(self):
        return self.__dict__.copy()


def _fake_field(default=None, default_factory=None, **kwargs):
    if default_factory is not None:
        return default_factory()
    return default


pydantic_module.BaseModel = _FakeBaseModel
pydantic_module.Field = _fake_field
sys.modules.setdefault('pydantic', pydantic_module)

httpx_module = types.ModuleType('httpx')
httpx_module.get = lambda *args, **kwargs: None
sys.modules.setdefault('httpx', httpx_module)

haystack_module = types.ModuleType('haystack')
components_module = types.ModuleType('haystack.components')
converters_module = types.ModuleType('haystack.components.converters')
fetchers_module = types.ModuleType('haystack.components.fetchers')


class _FakeHTMLToDocument:
    def run(self, sources):
        return {'documents': []}


class _FakeLinkContentFetcher:
    def run(self, urls):
        return {'streams': []}


converters_module.HTMLToDocument = _FakeHTMLToDocument
fetchers_module.LinkContentFetcher = _FakeLinkContentFetcher

sys.modules.setdefault('haystack', haystack_module)
sys.modules.setdefault('haystack.components', components_module)
sys.modules.setdefault('haystack.components.converters', converters_module)
sys.modules.setdefault('haystack.components.fetchers', fetchers_module)

from app.settings import Settings
from app.web_pipeline import WebSearchPipeline


class WebSearchPipelineNoiseTest(unittest.TestCase):
    def setUp(self) -> None:
        settings = Settings(
            ollama_url='http://ollama:11434',
            ollama_model='gemma2:2b',
            web_search_enabled=True,
            searxng_url='http://searxng:8080',
            search_timeout=10,
            search_max_results=5,
            search_language='fr',
            search_categories='general',
            search_safe_search=1,
            fetch_max_links=3,
        )
        self.pipeline = WebSearchPipeline(settings)

    def test_it_filters_table_like_segments_when_selecting_passages(self) -> None:
        noisy_segment = (
            "| 1 | Afrique du Sud | 400,26 milliards de dollars | $400 260 724 226 | 0,58% | $6 253 | "
            "0.36% | | 2 | Égypte | 389,06 milliards de dollars | $389 059 911 004 | 2,4% |"
        )
        useful_segment = (
            "Selon les estimations macroéconomiques publiées pour 2026, le PIB du Cameroun est présenté "
            "comme une valeur spécifique qu'il faut citer directement sans comparer inutilement avec d'autres pays."
        )
        content = f"{noisy_segment} {useful_segment}"

        passages = self.pipeline.select_passages(content, "PIB du Cameroun en 2026")

        self.assertEqual(1, len(passages))
        self.assertNotIn('|', passages[0])
        self.assertIn('valeur spécifique', passages[0])
        self.assertIn("d'autres pays", passages[0])

    def test_it_detects_structured_noise_patterns(self) -> None:
        self.assertTrue(
            self.pipeline.looks_like_structured_noise(
                "| 1 | Maroc | $154 430 996 | 2,4% | 5 631 | 0.24% | Sources | 1 référence(s) |"
            )
        )
        self.assertFalse(
            self.pipeline.looks_like_structured_noise(
                "Le rapport du FMI pour 2026 présente une estimation du PIB du Cameroun et précise le cadre méthodologique utilisé."
            )
        )


if __name__ == '__main__':
    unittest.main()
