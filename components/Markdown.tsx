import React from "react";
function inline(t: string) { return t.split(/(\*\*[^*]+\*\*)/g).map((p, i) => p.startsWith("**") && p.endsWith("**") && p.length > 4 ? <strong key={i}>{p.slice(2, -2)}</strong> : <span key={i}>{p}</span>); }
export default function Markdown({ text }: { text: string }) {
  const blocks = text.replace(/\r/g, "").replace(/^(#{1,3} .*)$/gm, "\n$1\n").split(/\n{2,}/).map(b => b.trim()).filter(Boolean);
  return (<div className="space-y-3 leading-relaxed">{blocks.map((b, i) => {
    const lines = b.split("\n");
    if (/^#{1,3} /.test(b)) { const lvl = b.match(/^#+/)![0].length; const t = b.replace(/^#+\s*/, ""); return lvl === 1 ? <h2 key={i} className="text-xl font-bold">{inline(t)}</h2> : <h3 key={i} className="text-lg font-semibold">{inline(t)}</h3>; }
    if (lines.every(l => /^[-*] /.test(l))) return <ul key={i} className="list-disc space-y-1 pl-6">{lines.map((l, j) => <li key={j}>{inline(l.slice(2))}</li>)}</ul>;
    if (lines.every(l => /^\d+\. /.test(l))) return <ol key={i} className="list-decimal space-y-1 pl-6">{lines.map((l, j) => <li key={j}>{inline(l.replace(/^\d+\.\s*/, ""))}</li>)}</ol>;
    return <p key={i}>{inline(b)}</p>;
  })}</div>);
}
