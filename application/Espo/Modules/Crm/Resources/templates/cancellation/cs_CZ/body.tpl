<p>Předmět: {{name}}</p>
<p>Začátek: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Zobrazit záznam</a></p>
{{/if}}
