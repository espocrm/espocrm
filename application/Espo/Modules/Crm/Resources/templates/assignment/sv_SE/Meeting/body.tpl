<p>{{assignerUserName}} har tilldelat dig följande post av typen {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Start: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Överordnad post: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Visa post</a></p>