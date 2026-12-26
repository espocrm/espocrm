<p>{{assignerUserName}} atribuiu-lhe o seguinte registo do tipo {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Início: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Registo principal: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Ver registo</a></p>