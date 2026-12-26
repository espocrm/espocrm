<p>{{assignerUserName}} назначил вам {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Начало: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Родительская запись: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Открыть запись</a></p>