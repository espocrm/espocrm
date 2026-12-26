<p>أسند إليك {{assignerUserName}} السجل من نوع {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>البداية: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>السجل الأصل: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">عرض السجل</a></p>