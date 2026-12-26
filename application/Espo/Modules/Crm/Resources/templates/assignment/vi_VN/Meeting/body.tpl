<p>{{assignerUserName}} đã giao {{entityTypeLowerFirst}} cho bạn.</p>
<p><strong>{{name}}</strong></p>
<p>Bắt đầu: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Bản ghi cha: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Xem bản ghi</a></p>