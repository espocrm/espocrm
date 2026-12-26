<p>제목: {{name}}</p>
<p>시작: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">레코드 보기</a></p>
{{/if}}
