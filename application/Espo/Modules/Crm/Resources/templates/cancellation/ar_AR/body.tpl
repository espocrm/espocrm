<p>الموضوع: {{name}}</p>
<p>البداية: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">عرض السجل</a></p>
{{/if}}
