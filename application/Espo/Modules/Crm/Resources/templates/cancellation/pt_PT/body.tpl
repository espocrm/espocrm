<p>Assunto: {{name}}</p>
<p>Início: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Ver registo</a></p>
{{/if}}
