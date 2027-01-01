// Safe Markdown renderer for chat answers.
// Raw HTML is escaped first, so model output can never inject markup;
// only the Markdown constructs below become elements. Links are limited
// to http/https/mailto and open in a new tab.
window.dadbanMarkdown = function (source) {
  const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const inline = s => esc(s)
    .replace(/`([^`]+)`/g, '<code dir="ltr">$1</code>')
    .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
    .replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>')
    .replace(/!\[([^\]]*)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/g, '<img class="dadban-img" src="$2" alt="$1" loading="lazy" style="max-width:100%;border-radius:12px;display:block;margin:8px 0">')
    .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|mailto:[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
  const lines = String(source ?? '').replace(/\r\n?/g, '\n').split('\n');
  let html = '', list = null, code = null, table = null;
  const closeList = () => { if (list) { html += '</' + list + '>'; list = null; } };
  const closeTable = () => {
    if (!table) return;
    html += '<table><thead><tr>' + table.head.map(c => '<th>' + inline(c) + '</th>').join('') + '</tr></thead><tbody>'
      + table.rows.map(r => '<tr>' + r.map(c => '<td>' + inline(c) + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
    table = null;
  };
  const cells = line => line.trim().replace(/^\||\|$/g, '').split('|').map(c => c.trim());
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    if (code !== null) {
      if (/^```/.test(line)) { html += '<pre dir="ltr"><code>' + esc(code.join('\n')) + '</code></pre>'; code = null; }
      else code.push(line);
      continue;
    }
    if (/^```/.test(line)) { closeList(); closeTable(); code = []; continue; }
    if (/^\s*\|.*\|\s*$/.test(line) && /^\s*\|?[\s:|-]+\|?\s*$/.test(lines[i + 1] || '')) {
      closeList(); table = { head: cells(line), rows: [] }; i++; continue;
    }
    if (table && /^\s*\|.*\|\s*$/.test(line)) { table.rows.push(cells(line)); continue; }
    closeTable();
    const heading = line.match(/^(#{1,4})\s+(.*)$/);
    if (heading) { closeList(); const level = Math.min(6, heading[1].length + 2); html += '<h' + level + '>' + inline(heading[2]) + '</h' + level + '>'; continue; }
    const bullet = line.match(/^\s*[-*•]\s+(.*)$/);
    const numbered = line.match(/^\s*\d+[.)]\s+(.*)$/);
    if (bullet || numbered) {
      const kind = bullet ? 'ul' : 'ol';
      if (list !== kind) { closeList(); html += '<' + kind + '>'; list = kind; }
      html += '<li>' + inline((bullet || numbered)[1]) + '</li>';
      continue;
    }
    closeList();
    if (line.trim() === '') continue;
    if (/^\s*(-{3,}|\*{3,})\s*$/.test(line)) { html += '<hr>'; continue; }
    html += '<p>' + inline(line) + '</p>';
  }
  if (code !== null) html += '<pre dir="ltr"><code>' + esc(code.join('\n')) + '</code></pre>';
  closeList(); closeTable();
  return html;
};
