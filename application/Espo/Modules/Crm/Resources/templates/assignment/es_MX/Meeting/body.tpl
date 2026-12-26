<p>{{assignerUserName}} te ha asignado el siguiente registro de tipo {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Inicio: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Registro principal: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Ver registro</a></p>