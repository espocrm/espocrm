<p>موضوع: {{name}}</p>
<p>آغاز: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">ریکارڈ دیکھیں</a></p>
{{/if}}
