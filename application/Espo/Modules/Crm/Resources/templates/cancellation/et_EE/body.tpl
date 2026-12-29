<p>Teema: {{name}}</p>
<p>Algus: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Vaata kirjet</a></p>
{{/if}}
