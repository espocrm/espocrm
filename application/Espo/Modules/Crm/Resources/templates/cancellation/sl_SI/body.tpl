<p>Zadeva: {{name}}</p>
<p>Začetek: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Prikaži zapis</a></p>
{{/if}}
