<p>Subiect: {{name}}</p>
<p>Început: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Vezi înregistrarea</a></p>
{{/if}}
