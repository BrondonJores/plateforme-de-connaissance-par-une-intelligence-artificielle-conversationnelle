function renderInlineBold(text, keyPrefix) {
  const parts = String(text).split(/(\*\*[^*]+\*\*)/g)

  return parts
    .filter(Boolean)
    .map(function (part, index) {
      if (/^\*\*[^*]+\*\*$/.test(part)) {
        return <strong key={keyPrefix + '-bold-' + index}>{part.slice(2, -2)}</strong>
      }

      return <span key={keyPrefix + '-text-' + index}>{part}</span>
    })
}

export function renderAssistantRichText(content) {
  const lines = String(content || '').split('\n')
  const blocks = []
  let listItems = []
  let paragraphLines = []

  function flushParagraph() {
    if (paragraphLines.length === 0) {
      return
    }

    const text = paragraphLines.join(' ').trim()
    if (text) {
      blocks.push({
        type: 'paragraph',
        text,
      })
    }
    paragraphLines = []
  }

  function flushList() {
    if (listItems.length === 0) {
      return
    }

    blocks.push({
      type: 'list',
      items: listItems,
    })
    listItems = []
  }

  lines.forEach(function (rawLine) {
    const line = rawLine.trim()

    if (!line) {
      flushParagraph()
      flushList()
      return
    }

    if (line.startsWith('* ')) {
      flushParagraph()
      listItems.push(line.slice(2).trim())
      return
    }

    flushList()
    paragraphLines.push(line)
  })

  flushParagraph()
  flushList()

  return blocks.map(function (block, blockIndex) {
    if (block.type === 'list') {
      return (
        <ul className="ml-5 list-disc space-y-2" key={'list-' + blockIndex}>
          {block.items.map(function (item, itemIndex) {
            return (
              <li key={'item-' + blockIndex + '-' + itemIndex}>
                {renderInlineBold(item, 'list-' + blockIndex + '-' + itemIndex)}
              </li>
            )
          })}
        </ul>
      )
    }

    return (
      <p key={'paragraph-' + blockIndex}>
        {renderInlineBold(block.text, 'paragraph-' + blockIndex)}
      </p>
    )
  })
}
