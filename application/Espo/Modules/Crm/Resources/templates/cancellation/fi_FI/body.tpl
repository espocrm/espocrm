<p>Aihe: {{name}}</p>
<p>Alkaa: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Näytä tietue</a></p>
{{/if}}
