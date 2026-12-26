<p>Tárgy: {{name}}</p>
<p>Kezdés: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Rekord megtekintése</a></p>
{{/if}}
