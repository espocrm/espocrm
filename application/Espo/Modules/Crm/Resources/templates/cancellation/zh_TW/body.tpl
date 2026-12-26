<p>主旨：{{name}}</p>
<p>開始時間：{{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">檢視記錄</a></p>
{{/if}}
