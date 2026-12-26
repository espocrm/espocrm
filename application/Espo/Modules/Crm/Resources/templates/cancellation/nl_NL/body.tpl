<p>Onderwerp: {{name}}</p>
<p>Begin: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Record bekijken</a></p>
{{/if}}
