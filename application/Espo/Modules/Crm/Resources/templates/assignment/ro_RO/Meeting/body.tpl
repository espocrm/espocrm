<p>{{assignerUserName}} ți-a atribuit următoarea înregistrare de tip {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Început: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Înregistrare părinte: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Vezi înregistrarea</a></p>