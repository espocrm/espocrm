<p>件名：{{name}}</p>
<p>開始：{{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">レコードを表示</a></p>
{{/if}}
