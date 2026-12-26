<p>Chủ đề: {{name}}</p>
<p>Bắt đầu: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Xem bản ghi</a></p>
{{/if}}
