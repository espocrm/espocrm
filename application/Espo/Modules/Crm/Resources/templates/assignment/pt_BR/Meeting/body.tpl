<p>{{assignerUserName}} atribuiu a você o seguinte registro do tipo {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Início: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Registro pai: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Ver registro</a></p>