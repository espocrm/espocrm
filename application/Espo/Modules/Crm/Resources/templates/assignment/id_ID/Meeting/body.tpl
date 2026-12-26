<p>{{assignerUserName}} telah menugaskan data berjenis {{entityTypeLowerFirst}} berikut kepada Anda.</p>
<p><strong>{{name}}</strong></p>
<p>Mulai: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Data induk: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Lihat data</a></p>