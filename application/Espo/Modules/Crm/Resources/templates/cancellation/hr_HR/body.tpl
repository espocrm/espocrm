<p>Predmet: {{name}}</p>
<p>Početak: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Prikaži zapis</a></p>
{{/if}}
