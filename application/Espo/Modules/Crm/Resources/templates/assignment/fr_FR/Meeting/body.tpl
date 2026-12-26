<p>{{assignerUserName}} vous a attribué la fiche de type {{entityTypeLowerFirst}} ci-dessous.</p>
<p><strong>{{name}}</strong></p>
<p>Début : {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Fiche parente : {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Voir la fiche</a></p>