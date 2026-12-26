<p>{{assignerUserName}} มอบหมายรายการประเภท {{entityTypeLowerFirst}} ต่อไปนี้ให้คุณ</p>
<p><strong>{{name}}</strong></p>
<p>เริ่มต้น: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>รายการหลัก: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">ดูรายการ</a></p>