<p>موضوع: {{name}}</p>
<p>شروع: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">مشاهدهٔ رکورد</a></p>
{{/if}}
