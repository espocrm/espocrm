<p>主题：{{name}}</p>
<p>开始时间：{{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">查看记录</a></p>
{{/if}}
