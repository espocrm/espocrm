<p>{{assignerUserName}} heeft de volgende vermelding van het type {{entityTypeLowerFirst}} aan jou toegewezen.</p>
<p><strong>{{name}}</strong></p>
<p>Begin: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Bovenliggend record: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Record bekijken</a></p>