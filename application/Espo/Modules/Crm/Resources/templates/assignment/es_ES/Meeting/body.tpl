<p>{{assignerUserName}} te ha asignado {{entityTypeLowerFirst}} a ti.</p>
<p><strong>{{name}}</strong></p>
<p>Comienzo: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Padre: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Ver registro</a></p>
