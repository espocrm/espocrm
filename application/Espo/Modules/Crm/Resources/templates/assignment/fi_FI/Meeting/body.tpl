<p>{{assignerUserName}} määritti sinut seuraavan tietueen vastuuhenkilöksi ({{entityTypeLowerFirst}}).</p>
<p><strong>{{name}}</strong></p>
<p>Alkaa: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Ylätietue: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Näytä tietue</a></p>