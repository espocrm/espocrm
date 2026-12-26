<p>{{assignerUserName}} این مورد از نوع {{entityTypeLowerFirst}} را به شما واگذار کرد.</p>
<p><strong>{{name}}</strong></p>
<p>شروع: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>رکورد والد: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">مشاهدهٔ رکورد</a></p>