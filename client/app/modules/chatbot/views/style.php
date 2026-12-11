<?php /* Styly modulu Chatbot (přehled, detail, nastavení). */ ?>
<style>
#cb .row{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap}
#cb .list{display:flex;flex-direction:column;gap:8px}
#cb .it{background:#fff;border-radius:10px;padding:12px 16px;display:flex;flex-direction:column;gap:4px;text-decoration:none;color:inherit;border:2px solid transparent}
#cb .it:hover{border-color:var(--ink)}
#cb .it .q{font-weight:700;font-size:15px;line-height:1.35}
#cb .it .m{font-size:12px;color:var(--muted);display:flex;flex-wrap:wrap;gap:4px 12px}
#cb .b{display:inline-block;font-size:12px;font-weight:700;padding:1px 9px;border-radius:999px;background:var(--chip);color:var(--ink)}
#cb .b.y{background:var(--yel)}
#cb .b.r{background:var(--red-soft);color:var(--red)}
#cb .b.g{background:var(--ok-soft);color:var(--green)}
#cb .talk{display:flex;flex-direction:column;gap:10px;background:var(--bg);padding:4px 0}
#cb .msg{max-width:80%;padding:10px 13px;border-radius:12px;background:#fff;font-size:14px;line-height:1.5;white-space:pre-wrap;word-wrap:break-word;align-self:flex-start}
#cb .msg.user{align-self:flex-end;background:var(--yel);font-weight:700}
#cb .msg.system{align-self:center;background:transparent;color:var(--muted);font-size:12px;padding:2px}
#cb .msg .tm{display:block;font-size:11px;color:var(--muted);font-weight:400;margin-top:4px}
#cb .tools{font-size:12px;color:var(--muted);margin-top:6px;white-space:normal}
#cb .cards{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;white-space:normal}
#cb .cards a{font-size:12px;background:var(--soft);border-radius:6px;padding:4px 8px;color:var(--ink);text-decoration:none;font-weight:700}
#cb textarea.kn{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;line-height:1.5;min-height:520px}
</style>
