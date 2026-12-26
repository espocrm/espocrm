<p>{{assignerUserName}} הקצה לך רשומה מסוג {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>התחלה: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>רשומת אב: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">הצגת הרשומה</a></p>