<p>Temat: {{name}}</p>
<p>Początek: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Zobacz rekord</a></p>
{{/if}}
