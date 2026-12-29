<p>{{assignerUserName}} määras sulle järgmise kirje ({{entityTypeLowerFirst}}).</p>
<p><strong>{{name}}</strong></p>
<p>Algus: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Ülemkirje: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Vaata kirjet</a></p>