<p>{{assignerUserName}} har tildelt dig følgende post af typen {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Start: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Overordnet post: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Vis post</a></p>