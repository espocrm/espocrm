<p>{{assignerUserName}} 님이 회원님에게 다음 항목을 할당했습니다(유형: {{entityTypeLowerFirst}}).</p>
<p><strong>{{name}}</strong></p>
<p>시작: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>상위 레코드: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">레코드 보기</a></p>