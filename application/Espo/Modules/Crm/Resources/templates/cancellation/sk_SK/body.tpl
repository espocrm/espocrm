<p>Predmet: {{name}}</p>
<p>Začiatok: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Zobraziť záznam</a></p>
{{/if}}
