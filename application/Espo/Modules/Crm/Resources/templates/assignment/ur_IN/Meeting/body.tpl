<p>{{assignerUserName}} نے آپ کو درج ذیل {{entityTypeLowerFirst}} تفویض کیا ہے۔</p>
<p><strong>{{name}}</strong></p>
<p>آغاز: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>بنیادی ریکارڈ: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">ریکارڈ دیکھیں</a></p>