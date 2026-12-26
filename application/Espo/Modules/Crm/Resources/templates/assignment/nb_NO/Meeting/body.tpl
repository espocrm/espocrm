<p>{{assignerUserName}} har tildelt deg følgende oppføring av typen {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Start: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Overordnet oppføring: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Vis oppføring</a></p>