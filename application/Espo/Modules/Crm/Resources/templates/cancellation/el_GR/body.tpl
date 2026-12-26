<p>Θέμα: {{name}}</p>
<p>Έναρξη: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Προβολή εγγραφής</a></p>
{{/if}}
