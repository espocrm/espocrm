<p>Tema: {{name}}</p>
<p>Pradžia: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Peržiūrėti įrašą</a></p>
{{/if}}
