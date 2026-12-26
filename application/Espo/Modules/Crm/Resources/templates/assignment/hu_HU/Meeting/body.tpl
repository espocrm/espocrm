<p>{{assignerUserName}} önhöz rendelte ezt: {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Kezdés: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Szülő: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Rekord megtekintése</a></p>
