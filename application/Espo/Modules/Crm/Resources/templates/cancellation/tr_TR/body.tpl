<p>Konu: {{name}}</p>
<p>Başlangıç: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Kaydı görüntüle</a></p>
{{/if}}
