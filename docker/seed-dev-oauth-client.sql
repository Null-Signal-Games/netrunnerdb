INSERT IGNORE INTO client (
    id,
    random_id,
    redirect_uris,
    secret,
    allowed_grant_types,
    name
) VALUES (
    1,
    '4j2w0q3bwjcwkskgcg4gwcc84gs8k44gwooo0k4sgsg8k8o4ck',
    'a:2:{i:0;s:45:"http://localhost:8080/api/doc/oauth2-redirect";i:1;s:57:"http://localhost:8080/app_dev.php/api/doc/oauth2-redirect";}',
    '4tpcf73xvdesos0o0o8kg8c0cs84g4ggosows4g4scsk48sccg',
    'a:2:{i:0;s:18:"authorization_code";i:1;s:13:"refresh_token";}',
    'Local V2 API Docs'
);
