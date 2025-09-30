#!/bin/bash
(crontab -l | grep -v "/opt/alt/php82 /home/u627760774/domains/painel.appmovy.com/public_html/artisan dm:disbursement") | crontab -
(crontab -l ; echo "00 00 * * 0 /opt/alt/php82 /home/u627760774/domains/painel.appmovy.com/public_html/artisan dm:disbursement") | crontab -
(crontab -l | grep -v "/opt/alt/php82 /home/u627760774/domains/painel.appmovy.com/public_html/artisan store:disbursement") | crontab -
(crontab -l ; echo "00 00 * * 0 /opt/alt/php82 /home/u627760774/domains/painel.appmovy.com/public_html/artisan store:disbursement") | crontab -
