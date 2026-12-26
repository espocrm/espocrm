<p>נושא: {{name}}</p>
<p>התחלה: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">הצגת הרשומה</a></p>
{{/if}}
