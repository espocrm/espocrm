<p>หัวข้อ: {{name}}</p>
<p>เริ่มต้น: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">ดูรายการ</a></p>
{{/if}}
